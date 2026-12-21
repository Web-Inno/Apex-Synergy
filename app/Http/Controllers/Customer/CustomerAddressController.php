<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Services\ContactNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class CustomerAddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()
            ->customerAddresses()
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        return response()->json(['data' => $addresses]);
    }

    public function store(Request $request, ContactNormalizer $normalizer): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['sometimes', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'address_line' => ['required', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:100'],
            'township' => ['nullable', 'string', 'max:100'],
            'state_region' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'landmark' => ['nullable', 'string', 'max:200'],
            'building_name' => ['nullable', 'string', 'max:150'],
            'floor' => ['nullable', 'string', 'max:50'],
            'apartment' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'location_accuracy' => ['nullable', 'numeric', 'min:0', 'max:50000'],
            'location_source' => ['nullable', 'string', Rule::in(['gps', 'manual_pin', 'saved_address', 'geocoded'])],
            'delivery_instructions' => ['nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        try {
            $validated['contact_phone'] = $normalizer->normalizePhone($validated['contact_phone']);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['contact_phone' => [$e->getMessage()]],
            ], 422);
        }

        $address = DB::transaction(function () use ($request, $validated) {
            $user = $request->user();
            $makeDefault = (bool) ($validated['is_default'] ?? ! $user->customerAddresses()->exists());

            if ($makeDefault) {
                $user->customerAddresses()->update(['is_default' => false]);
            }

            return $user->customerAddresses()->create([
                ...$validated,
                'location_source' => $validated['location_source'] ?? 'manual_pin',
                'verified_at' => isset($validated['latitude'], $validated['longitude']) ? now() : null,
                'phone_verified_at' => null,
                'is_default' => $makeDefault,
            ]);
        });

        return response()->json(['data' => $address], 201);
    }

    public function update(Request $request, CustomerAddress $address, ContactNormalizer $normalizer): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'label' => ['sometimes', 'string', 'max:50'],
            'recipient_name' => ['sometimes', 'required', 'string', 'max:150'],
            'contact_phone' => ['sometimes', 'required', 'string', 'max:20'],
            'address_line' => ['sometimes', 'required', 'string', 'max:1000'],
            'city' => ['sometimes', 'required', 'string', 'max:100'],
            'township' => ['nullable', 'string', 'max:100'],
            'state_region' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'landmark' => ['nullable', 'string', 'max:200'],
            'building_name' => ['nullable', 'string', 'max:150'],
            'floor' => ['nullable', 'string', 'max:50'],
            'apartment' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'location_accuracy' => ['nullable', 'numeric', 'min:0', 'max:50000'],
            'location_source' => ['nullable', 'string', Rule::in(['gps', 'manual_pin', 'saved_address', 'geocoded'])],
            'delivery_instructions' => ['nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['contact_phone'])) {
            try {
                $normalizedPhone = $normalizer->normalizePhone($validated['contact_phone']);
            } catch (InvalidArgumentException $e) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => ['contact_phone' => [$e->getMessage()]],
                ], 422);
            }

            if ($normalizedPhone !== $address->contact_phone) {
                $validated['phone_verified_at'] = null;
            }

            $validated['contact_phone'] = $normalizedPhone;
        }

        DB::transaction(function () use ($request, $address, $validated) {
            if (! empty($validated['is_default'])) {
                $request->user()->customerAddresses()
                    ->whereKeyNot($address->id)
                    ->update(['is_default' => false]);
            }

            $address->update($validated);
        });

        return response()->json(['data' => $address->refresh()]);
    }

    public function setDefault(Request $request, CustomerAddress $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        DB::transaction(function () use ($request, $address) {
            $request->user()->customerAddresses()->update(['is_default' => false]);
            $address->forceFill(['is_default' => true])->save();
        });

        return response()->json(['data' => $address->refresh()]);
    }

    public function destroy(Request $request, CustomerAddress $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $address->delete();

        return response()->json(['message' => 'Address deleted.']);
    }
}
