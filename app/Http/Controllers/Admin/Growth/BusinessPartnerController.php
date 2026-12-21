<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\BusinessPartner;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BusinessPartnerController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = BusinessPartner::query()->latest('id');

        if ($request->filled('partner_type')) {
            $query->where('partner_type', $request->string('partner_type')->toString());
        }

        return response()->json(['data' => $query->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:180', 'unique:business_partners,slug'],
            'partner_type' => ['required', 'string', Rule::in(['bank', 'digital_wallet', 'beverage_brand', 'food_brand', 'retail', 'corporate', 'other'])],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'verification_status' => ['nullable', 'string', Rule::in(['pending', 'verified', 'rejected'])],
            'is_active' => ['boolean'],
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']).'-'.Str::lower(Str::random(4));
        if (($validated['verification_status'] ?? 'pending') === 'verified') {
            $validated['verified_by'] = $request->user()->id;
            $validated['verified_at'] = now();
        }

        $partner = BusinessPartner::create($validated);

        $this->audit->record($request, 'business_partner.created', 'business_partners', $partner, null, $partner->only(['id', 'name', 'partner_type', 'verification_status']));

        return response()->json(['data' => $partner], 201);
    }

    public function update(Request $request, BusinessPartner $partner): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'partner_type' => ['sometimes', 'string', Rule::in(['bank', 'digital_wallet', 'beverage_brand', 'food_brand', 'retail', 'corporate', 'other'])],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'verification_status' => ['sometimes', 'string', Rule::in(['pending', 'verified', 'rejected'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $partner->only(['name', 'partner_type', 'verification_status', 'is_active']);
        if (($validated['verification_status'] ?? null) === 'verified' && $partner->verified_at === null) {
            $validated['verified_by'] = $request->user()->id;
            $validated['verified_at'] = now();
        }

        $partner->update($validated);

        $this->audit->record($request, 'business_partner.updated', 'business_partners', $partner, $old, $partner->only(['name', 'partner_type', 'verification_status', 'is_active']));

        return response()->json(['data' => $partner->refresh()]);
    }
}
