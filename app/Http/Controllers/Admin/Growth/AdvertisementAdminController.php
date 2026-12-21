<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Services\Advertising\AdvertisementService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class AdvertisementAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Advertisement::query()
            ->with(['package:id,name,slug,price', 'placement:id,name,code', 'restaurantProfile:id,name', 'invoice'])
            ->latest('id');

        if ($request->filled('approval_status')) {
            $query->where('approval_status', $request->string('approval_status')->toString());
        }

        if ($request->filled('publication_status')) {
            $query->where('publication_status', $request->string('publication_status')->toString());
        }

        return response()->json(['data' => $query->paginate(20)]);
    }

    public function store(Request $request, AdvertisementService $service): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'advertiser_type' => ['required', 'string', Rule::in(['restaurant', 'business_partner', 'platform'])],
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'business_partner_id' => ['nullable', 'integer', 'exists:business_partners,id'],
            'promotional_campaign_id' => ['nullable', 'integer', 'exists:promotional_campaigns,id'],
            'advertising_package_id' => ['nullable', 'integer', 'exists:advertising_packages,id'],
            'advertising_placement_id' => ['required', 'integer', 'exists:advertising_placements,id'],
            'ad_type' => ['required', 'string', 'max:50'],
            'is_house_ad' => ['boolean'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'desktop_image' => ['nullable', 'string', 'max:255'],
            'mobile_image' => ['nullable', 'string', 'max:255'],
            'destination_url' => ['nullable', 'url:http,https', 'max:500'],
            'target_restaurant_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'target_menu_item_id' => ['nullable', 'integer', 'exists:menu_items,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'price_snapshot' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $ad = $service->create($validated, $request->user()->id, true);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record($request, 'advertisement.created', 'advertisements', $ad, null, $ad->only(['id', 'name', 'ad_type', 'is_house_ad', 'price_snapshot']));

        return response()->json(['data' => $ad], 201);
    }

    public function review(Request $request, Advertisement $advertisement, AdvertisementService $service): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['approve', 'reject', 'revision', 'pause', 'cancel'])],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = $advertisement->only(['approval_status', 'publication_status', 'payment_status']);

        try {
            $updated = $service->review($advertisement, $validated['action'], $request->user()->id, $validated['reason'] ?? null);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record(
            $request,
            'advertisement.'.$validated['action'],
            'advertisements',
            $updated,
            $old,
            $updated->only(['approval_status', 'publication_status', 'payment_status', 'rejection_reason'])
        );

        return response()->json(['data' => $updated]);
    }
}
