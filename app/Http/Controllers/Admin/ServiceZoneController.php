<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryFeeRule;
use App\Models\Order;
use App\Models\ServiceZone;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceZoneController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.service-zones.index', [
                'mapConfig' => [
                    'defaultLat' => (float) config('location.default_viewport.lat', 16.805),
                    'defaultLng' => (float) config('location.default_viewport.lng', 96.15),
                    'defaultZoom' => (int) config('location.default_viewport.zoom', 13),
                    'tileUrl' => (string) config('location.tile_provider.url', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'),
                    'tileAttribution' => (string) config('location.tile_provider.attribution', '&copy; OpenStreetMap contributors'),
                    'geocodeUrl' => route('location.geocode.search'),
                ],
            ]);
        }

        $query = ServiceZone::query()
                ->with(['feeRules' => fn ($query) => $query->orderBy('minimum_distance_km')->orderBy('id')])
                ->withCount(['branchAssignments', 'riderAssignments'])
                ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.trim($request->string('q')->toString()).'%'))
                ->orderBy('id');

        if ($request->filled('page') || $request->filled('per_page')) {
            $perPage = min(100, max(1, (int) $request->input('per_page', 20)));
            $page = $query->paginate($perPage);
            return response()->json(['data' => $page->items(), 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(), 'per_page' => $page->perPage()]]);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function show(ServiceZone $serviceZone): JsonResponse
    {
        return response()->json([
            'data' => $serviceZone->load([
                'feeRules' => fn ($query) => $query->orderBy('minimum_distance_km')->orderBy('id'),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'boundary' => ['required', 'array'],
            'base_delivery_fee' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->validateBoundary($validated['boundary']);

        $zone = DB::transaction(function () use ($request, $validated) {
            $zone = ServiceZone::create([
                'name' => $validated['name'],
                'boundary' => $validated['boundary'],
                'base_delivery_fee' => $validated['base_delivery_fee'],
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $this->audit->record(
                $request,
                'service_zone.created',
                'service_zones',
                $zone,
                null,
                $zone->only(['name', 'boundary', 'base_delivery_fee', 'is_active'])
            );

            return $zone;
        });

        return response()->json(['data' => $zone], 201);
    }

    public function update(Request $request, ServiceZone $serviceZone): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'boundary' => ['sometimes', 'array'],
            'base_delivery_fee' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validated === []) {
            throw ValidationException::withMessages([
                'zone' => ['Provide at least one field to update.'],
            ]);
        }

        if (array_key_exists('boundary', $validated)) {
            $this->validateBoundary($validated['boundary']);
        }

        DB::transaction(function () use ($request, $serviceZone, $validated): void {
            $zone = ServiceZone::query()->whereKey($serviceZone->id)->lockForUpdate()->firstOrFail();
            $old = $zone->only(['name', 'boundary', 'base_delivery_fee', 'is_active']);

            $zone->fill($validated)->save();

            $this->audit->record(
                $request,
                'service_zone.updated',
                'service_zones',
                $zone,
                $old,
                $zone->only(['name', 'boundary', 'base_delivery_fee', 'is_active'])
            );
        });

        return response()->json(['data' => $serviceZone->refresh()->load('feeRules')]);
    }

    public function updateStatus(Request $request, ServiceZone $serviceZone): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $serviceZone, $validated): void {
            $zone = ServiceZone::query()->whereKey($serviceZone->id)->lockForUpdate()->firstOrFail();
            $old = ['is_active' => $zone->is_active];

            $zone->forceFill(['is_active' => $validated['is_active']])->save();

            $this->audit->record(
                $request,
                'service_zone.status.updated',
                'service_zones',
                $zone,
                $old,
                ['is_active' => $zone->is_active]
            );
        });

        return response()->json(['data' => $serviceZone->refresh()->load('feeRules')]);
    }

    public function destroy(Request $request, ServiceZone $serviceZone): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $serviceZone) {
            $zone = ServiceZone::query()->whereKey($serviceZone->id)->lockForUpdate()->firstOrFail();

            $ruleIds = $zone->feeRules()->lockForUpdate()->pluck('id');
            $references = [
                'fee rules' => $ruleIds->isNotEmpty(),
                'branch assignments' => $zone->branchAssignments()->lockForUpdate()->exists(),
                'rider assignments' => $zone->riderAssignments()->lockForUpdate()->exists(),
                'historical orders' => $ruleIds->isNotEmpty() && Order::query()->whereIn('applied_pricing_rule_id', $ruleIds)->exists(),
            ];
            $blockedBy = array_keys(array_filter($references));
            if ($blockedBy !== []) {
                return [
                    'error' => 'This service zone is referenced by '.implode(', ', $blockedBy).'. Deactivate it instead; referenced zones are retained for history.',
                    'status' => 422,
                ];
            }

            $old = $zone->only(['name', 'boundary', 'base_delivery_fee', 'is_active']);
            $zoneId = $zone->id;
            $zone->delete();

            $deleted = (new ServiceZone)->setRawAttributes(['id' => $zoneId], true);

            $this->audit->record(
                $request,
                'service_zone.deleted',
                'service_zones',
                $deleted,
                $old,
                null
            );

            return ['message' => 'Service zone deleted.'];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json($result);
    }

    public function storeFeeRule(Request $request, ServiceZone $serviceZone): JsonResponse
    {
        $validated = $request->validate([
            'minimum_distance_km' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'maximum_distance_km' => ['nullable', 'numeric', 'min:0', 'max:9999.99', 'gt:minimum_distance_km'],
            'fee' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $rule = DB::transaction(function () use ($request, $serviceZone, $validated) {
            $zone = ServiceZone::query()->whereKey($serviceZone->id)->lockForUpdate()->firstOrFail();

            $this->assertNoOverlappingActiveRule($zone, (float) $validated['minimum_distance_km'], $validated['maximum_distance_km'] ?? null);

            $rule = $zone->feeRules()->create([
                'minimum_distance_km' => $validated['minimum_distance_km'],
                'maximum_distance_km' => $validated['maximum_distance_km'] ?? null,
                'fee' => $validated['fee'],
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $this->audit->record(
                $request,
                'delivery_fee_rule.created',
                'service_zones',
                $rule,
                null,
                $rule->only(['service_zone_id', 'minimum_distance_km', 'maximum_distance_km', 'fee', 'is_active'])
            );

            return $rule;
        });

        return response()->json(['data' => $rule], 201);
    }

    public function updateFeeRule(Request $request, ServiceZone $serviceZone, DeliveryFeeRule $feeRule): JsonResponse
    {
        $this->ensureRuleBelongsToZone($serviceZone, $feeRule);

        $validated = $request->validate([
            'minimum_distance_km' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999.99'],
            'maximum_distance_km' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:9999.99'],
            'fee' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validated === []) {
            throw ValidationException::withMessages([
                'fee_rule' => ['Provide at least one field to update.'],
            ]);
        }

        DB::transaction(function () use ($request, $feeRule, $validated): void {
            $rule = DeliveryFeeRule::query()->whereKey($feeRule->id)->lockForUpdate()->firstOrFail();
            if ($validated['is_active']) {
                $zone = ServiceZone::query()->whereKey($rule->service_zone_id)->lockForUpdate()->firstOrFail();
                $this->assertNoOverlappingActiveRule($zone, (float) $rule->minimum_distance_km, $rule->maximum_distance_km, $rule->id);
            }
            $old = $rule->only(['minimum_distance_km', 'maximum_distance_km', 'fee', 'is_active']);

            $newMinimum = array_key_exists('minimum_distance_km', $validated)
                ? (float) $validated['minimum_distance_km']
                : (float) $rule->minimum_distance_km;

            $newMaximum = array_key_exists('maximum_distance_km', $validated)
                ? ($validated['maximum_distance_km'] !== null ? (float) $validated['maximum_distance_km'] : null)
                : ($rule->maximum_distance_km !== null ? (float) $rule->maximum_distance_km : null);

            if ($newMaximum !== null && $newMaximum <= $newMinimum) {
                throw ValidationException::withMessages([
                    'maximum_distance_km' => ['The maximum distance must be greater than the minimum distance.'],
                ]);
            }

            $zone = ServiceZone::query()->whereKey($rule->service_zone_id)->lockForUpdate()->firstOrFail();
            if (($validated['is_active'] ?? $rule->is_active) === true) {
                $this->assertNoOverlappingActiveRule($zone, $newMinimum, $newMaximum, $rule->id);
            }

            $rule->fill($validated)->save();

            $this->audit->record(
                $request,
                'delivery_fee_rule.updated',
                'service_zones',
                $rule,
                $old,
                $rule->only(['minimum_distance_km', 'maximum_distance_km', 'fee', 'is_active'])
            );
        });

        return response()->json(['data' => $feeRule->refresh()]);
    }

    public function updateFeeRuleStatus(Request $request, ServiceZone $serviceZone, DeliveryFeeRule $feeRule): JsonResponse
    {
        $this->ensureRuleBelongsToZone($serviceZone, $feeRule);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $feeRule, $validated): void {
            $rule = DeliveryFeeRule::query()->whereKey($feeRule->id)->lockForUpdate()->firstOrFail();
            $old = ['is_active' => $rule->is_active];

            $rule->forceFill(['is_active' => $validated['is_active']])->save();

            $this->audit->record(
                $request,
                'delivery_fee_rule.status.updated',
                'service_zones',
                $rule,
                $old,
                ['is_active' => $rule->is_active]
            );
        });

        return response()->json(['data' => $feeRule->refresh()]);
    }

    public function destroyFeeRule(Request $request, ServiceZone $serviceZone, DeliveryFeeRule $feeRule): JsonResponse
    {
        $this->ensureRuleBelongsToZone($serviceZone, $feeRule);

        DB::transaction(function () use ($request, $feeRule): void {
            $rule = DeliveryFeeRule::query()->whereKey($feeRule->id)->lockForUpdate()->firstOrFail();
            if (Order::query()->where('applied_pricing_rule_id', $rule->id)->exists()) {
                throw ValidationException::withMessages(['fee_rule' => ['This fee rule is referenced by historical orders and cannot be deleted. Deactivate it instead.']]);
            }
            $old = $rule->only(['service_zone_id', 'minimum_distance_km', 'maximum_distance_km', 'fee', 'is_active']);
            $ruleId = $rule->id;
            $zoneId = $rule->service_zone_id;
            $rule->delete();

            $deleted = (new DeliveryFeeRule)->setRawAttributes([
                'id' => $ruleId,
                'service_zone_id' => $zoneId,
            ], true);

            $this->audit->record(
                $request,
                'delivery_fee_rule.deleted',
                'service_zones',
                $deleted,
                $old,
                null
            );
        });

        return response()->json(['message' => 'Delivery fee rule deleted.']);
    }

    private function ensureRuleBelongsToZone(ServiceZone $zone, DeliveryFeeRule $rule): void
    {
        abort_if((int) $rule->service_zone_id !== (int) $zone->id, 404);
    }

    private function assertNoOverlappingActiveRule(ServiceZone $zone, float $minimum, mixed $maximum, ?int $ignoreId = null): void
    {
        $maximum = $maximum !== null ? (float) $maximum : null;
        $overlap = $zone->feeRules()
            ->where('is_active', true)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->get()
            ->contains(function (DeliveryFeeRule $rule) use ($minimum, $maximum): bool {
                $existingMin = (float) $rule->minimum_distance_km;
                $existingMax = $rule->maximum_distance_km !== null ? (float) $rule->maximum_distance_km : INF;
                $candidateMax = $maximum ?? INF;
                return $minimum <= $existingMax && $existingMin <= $candidateMax;
            });
        if ($overlap) throw ValidationException::withMessages(['minimum_distance_km' => ['Active delivery fee ranges cannot overlap. Deactivate or adjust the conflicting tier first.']]);
    }

    /**
     * @param  array<mixed>  $boundary
     */
    private function validateBoundary(array $boundary): void
    {
        if ($boundary === []) {
            $this->invalidBoundary('The boundary must contain a supported shape.');
        }

        if (array_is_list($boundary)) {
            $this->validateSimplePolygon($boundary);

            return;
        }

        if (array_key_exists('min_lat', $boundary)
            || array_key_exists('max_lat', $boundary)
            || array_key_exists('min_lng', $boundary)
            || array_key_exists('max_lng', $boundary)) {
            $this->validateBoundingBox($boundary);

            return;
        }

        if (array_key_exists('center_lat', $boundary)
            || array_key_exists('center_lng', $boundary)
            || array_key_exists('radius_km', $boundary)) {
            $this->validateCircle($boundary);

            return;
        }

        if (($boundary['type'] ?? null) === 'Polygon') {
            $this->validateGeoJsonPolygon($boundary);

            return;
        }

        $this->invalidBoundary('The boundary must be a bounding box, circle, GeoJSON Polygon, or polygon vertex list.');
    }

    /**
     * @param  array<string, mixed>  $boundary
     */
    private function validateBoundingBox(array $boundary): void
    {
        $required = ['min_lat', 'max_lat', 'min_lng', 'max_lng'];

        foreach ($required as $key) {
            if (! array_key_exists($key, $boundary)) {
                $this->invalidBoundary("The boundary.{$key} field is required for a bounding box.");
            }

            if (! is_numeric($boundary[$key])) {
                $this->invalidBoundary("The boundary.{$key} field must be numeric.");
            }
        }

        $minLat = (float) $boundary['min_lat'];
        $maxLat = (float) $boundary['max_lat'];
        $minLng = (float) $boundary['min_lng'];
        $maxLng = (float) $boundary['max_lng'];

        if ($minLat < -90 || $maxLat > 90 || $minLng < -180 || $maxLng > 180) {
            $this->invalidBoundary('Bounding box coordinates are outside valid latitude/longitude ranges.');
        }

        if ($minLat >= $maxLat || $minLng >= $maxLng) {
            $this->invalidBoundary('Bounding box minimums must be less than their corresponding maximums.');
        }
    }

    /**
     * @param  array<string, mixed>  $boundary
     */
    private function validateCircle(array $boundary): void
    {
        foreach (['center_lat', 'center_lng', 'radius_km'] as $key) {
            if (! array_key_exists($key, $boundary)) {
                $this->invalidBoundary("The boundary.{$key} field is required for a circle.");
            }

            if (! is_numeric($boundary[$key])) {
                $this->invalidBoundary("The boundary.{$key} field must be numeric.");
            }
        }

        $lat = (float) $boundary['center_lat'];
        $lng = (float) $boundary['center_lng'];
        $radius = (float) $boundary['radius_km'];

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            $this->invalidBoundary('Circle center coordinates are outside valid latitude/longitude ranges.');
        }

        if ($radius <= 0) {
            $this->invalidBoundary('Circle radius_km must be greater than zero.');
        }
    }

    /**
     * @param  array<string, mixed>  $boundary
     */
    private function validateGeoJsonPolygon(array $boundary): void
    {
        $ring = $boundary['coordinates'][0] ?? null;

        if (! is_array($ring) || count($ring) < 3) {
            $this->invalidBoundary('A GeoJSON Polygon requires an outer ring with at least three coordinate pairs.');
        }

        foreach ($ring as $pair) {
            if (! is_array($pair) || count($pair) < 2 || ! is_numeric($pair[0] ?? null) || ! is_numeric($pair[1] ?? null)) {
                $this->invalidBoundary('Each GeoJSON Polygon coordinate must be a [longitude, latitude] numeric pair.');
            }

            $lng = (float) $pair[0];
            $lat = (float) $pair[1];

            if ($lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
                $this->invalidBoundary('GeoJSON Polygon coordinates are outside valid latitude/longitude ranges.');
            }
        }
    }

    /**
     * @param  array<mixed>  $vertices
     */
    private function validateSimplePolygon(array $vertices): void
    {
        if (count($vertices) < 3) {
            $this->invalidBoundary('A polygon requires at least three vertices.');
        }

        foreach ($vertices as $index => $vertex) {
            if (! is_array($vertex)) {
                $this->invalidBoundary("Polygon vertex {$index} must be an array.");
            }

            if (array_key_exists('lat', $vertex) || array_key_exists('lng', $vertex)) {
                $lat = $vertex['lat'] ?? null;
                $lng = $vertex['lng'] ?? null;
            } else {
                $lat = $vertex[0] ?? null;
                $lng = $vertex[1] ?? null;
            }

            if (! is_numeric($lat) || ! is_numeric($lng)) {
                $this->invalidBoundary("Polygon vertex {$index} must contain numeric latitude and longitude values.");
            }

            if ((float) $lat < -90 || (float) $lat > 90 || (float) $lng < -180 || (float) $lng > 180) {
                $this->invalidBoundary("Polygon vertex {$index} is outside valid latitude/longitude ranges.");
            }
        }
    }

    private function invalidBoundary(string $message): never
    {
        throw ValidationException::withMessages([
            'boundary' => [$message],
        ]);
    }
}
