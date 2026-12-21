<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\SponsorshipPackage;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SponsorshipPackageController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => SponsorshipPackage::query()->orderBy('default_contribution')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:sponsorship_packages,name'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:sponsorship_packages,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_contribution' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'benefits' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        $package = SponsorshipPackage::create($validated);

        $this->audit->record($request, 'sponsorship_package.created', 'sponsorship_packages', $package, null, $package->toArray());

        return response()->json(['data' => $package], 201);
    }

    public function update(Request $request, SponsorshipPackage $package): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120', Rule::unique('sponsorship_packages', 'name')->ignore($package->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_contribution' => ['sometimes', 'numeric', 'min:0'],
            'benefits' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $package->toArray();
        $package->update($validated);

        $this->audit->record($request, 'sponsorship_package.updated', 'sponsorship_packages', $package, $old, $package->refresh()->toArray());

        return response()->json(['data' => $package]);
    }
}
